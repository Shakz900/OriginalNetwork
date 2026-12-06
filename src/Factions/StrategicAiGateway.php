<?php
declare(strict_types=1);

namespace Network\Core\Factions;

use Network\Core\Main;
use RuntimeException;
use Throwable;

/**
 * Optional external strategy advisor. All game actions remain server-authoritative.
 * cURL multi is polled without a blocking wait from the normal server tick.
 */
final class StrategicAiGateway{
    private $multi = null;
    private $handle = null;
    private bool $inFlight = false;
    private int $lastRequest = 0;
    private string $lastError = "";

    public function __construct(private Main $plugin){}

    private function getProvider():string{
        $provider=strtolower((string)$this->plugin->getConfig()->getNested("ai.strategy.provider","openai"));
        return in_array($provider,["openai","gemini"],true)?$provider:"openai";
    }

    private function getModel():string{
        $provider=$this->getProvider();
        $model=trim((string)$this->plugin->getConfig()->getNested("ai.strategy.model",""));
        if($model===""||($provider==="gemini"&&$model==="gpt-6.2-astra")||($provider==="openai"&&$model==="gemini-3.8-flash")){
            return $provider==="gemini"?"gemini-3.8-flash":"gpt-6.2-astra";
        }
        return $model;
    }

    private function getApiKeyEnvironmentName():string{
        $provider=$this->getProvider();
        $default=$provider==="gemini"?"GEMINI_API_KEY":"OPENAI_API_KEY";
        $configured=trim((string)$this->plugin->getConfig()->getNested("ai.strategy.api-key-env",$default));
        if($configured===""||($provider==="gemini"&&$configured==="OPENAI_API_KEY")||($provider==="openai"&&$configured==="GEMINI_API_KEY")){
            return $default;
        }
        return $configured;
    }

    public function isConfigured():bool{
        if(!(bool)$this->plugin->getConfig()->getNested("ai.strategy.enabled",false)||!function_exists("curl_multi_init")){return false;}
        $key=getenv($this->getApiKeyEnvironmentName());
        return is_string($key)&&$key!=="";
    }

    public function getStatus():array{
        return [
            "enabled"=>(bool)$this->plugin->getConfig()->getNested("ai.strategy.enabled",false),
            "provider"=>$this->getProvider(),
            "model"=>$this->getModel(),
            "key_env"=>$this->getApiKeyEnvironmentName(),
            "configured"=>$this->isConfigured(),
            "in_flight"=>$this->inFlight,
            "last_error"=>$this->lastError
        ];
    }

    public function submit(array $snapshot):bool{
        if(!$this->isConfigured()||$this->inFlight){return false;}
        $interval=max(120,(int)$this->plugin->getConfig()->getNested("ai.strategy.interval-seconds",600));
        if(time()-$this->lastRequest<$interval){return false;}
        $provider=$this->getProvider();$model=$this->getModel();
        $key=getenv($this->getApiKeyEnvironmentName());
        if(!is_string($key)||$key===""){return false;}

        $instructions="You are a strategy advisor for a simulated Minecraft factions world. Return ONLY JSON: {\"orders\":[{\"faction_id\":string,\"target_id\":string,\"stance\":\"scout|mobilise|defend|ally|rival\",\"priority\":1-5}]}. Only use IDs in the supplied snapshot. Never invent factions. Avoid attacking allies. Prefer defensible objectives, sustainable campaigns and balanced opponents. This is advisory only; the game server validates every order.";
        $worldJson=json_encode($snapshot,JSON_THROW_ON_ERROR);
        $url="";$headers=["Content-Type: application/json"];
        if($provider==="gemini"){
            $url="https://generativelanguage.googleapis.com/v1beta/interactions";
            $headers[]="x-goog-api-key: ".$key;
            $body=json_encode([
                "model"=>$model,
                "input"=>$instructions."\nWorld snapshot:\n".$worldJson,
                "store"=>false
            ],JSON_THROW_ON_ERROR);
        }else{
            $url="https://api.openai.com/v1/responses";
            $headers[]="Authorization: Bearer ".$key;
            $body=json_encode([
                "model"=>$model,
                "instructions"=>$instructions,
                "input"=>$worldJson,
                "max_output_tokens"=>350,
                "store"=>false,
                "text"=>["format"=>["type"=>"json_object"]]
            ],JSON_THROW_ON_ERROR);
        }

        $handle=curl_init($url);
        if($handle===false){$this->lastError="Could not initialise cURL";return false;}
        $configured=curl_setopt_array($handle,[
            CURLOPT_POST=>true,
            CURLOPT_POSTFIELDS=>$body,
            CURLOPT_HTTPHEADER=>$headers,
            CURLOPT_RETURNTRANSFER=>true,
            CURLOPT_CONNECTTIMEOUT=>3,
            CURLOPT_TIMEOUT=>15,
            CURLOPT_SSL_VERIFYPEER=>true,
            CURLOPT_SSL_VERIFYHOST=>2
        ]);
        if(!$configured){curl_close($handle);$this->lastError="Could not configure AI HTTP request";return false;}
        $multi=curl_multi_init();
        if($multi===false){curl_close($handle);$this->lastError="Could not initialise cURL multi";return false;}
        $addStatus=curl_multi_add_handle($multi,$handle);
        if($addStatus!==CURLM_OK){curl_multi_close($multi);curl_close($handle);$this->lastError="Could not queue AI HTTP request";return false;}

        $this->multi=$multi;$this->handle=$handle;$this->inFlight=true;
        $this->lastRequest=time();$this->lastError="";
        return true;
    }

    /** Poll cURL without curl_multi_select() or a blocking sleep. */
    public function poll():?array{
        if(!$this->inFlight||$this->multi===null||$this->handle===null){return null;}
        do{$status=curl_multi_exec($this->multi,$running);}while($status===CURLM_CALL_MULTI_PERFORM);
        if($running>0&&$status===CURLM_OK){return null;}

        $body=(string)curl_multi_getcontent($this->handle);
        $http=(int)curl_getinfo($this->handle,CURLINFO_HTTP_CODE);
        $error=curl_error($this->handle);
        curl_multi_remove_handle($this->multi,$this->handle);
        curl_close($this->handle);curl_multi_close($this->multi);
        $this->handle=null;$this->multi=null;$this->inFlight=false;
        if($status!==CURLM_OK||$http<200||$http>=300){
            $this->lastError=$error!==""?$error:"AI provider returned HTTP ".$http;
            return null;
        }
        try{
            $decoded=json_decode($body,true,512,JSON_THROW_ON_ERROR);
            $text=$this->extractText($decoded);
            $start=strpos($text,"{");$end=strrpos($text,"}");
            if($start===false||$end===false||$end<$start){throw new RuntimeException("AI response did not contain JSON");}
            $plan=json_decode(substr($text,$start,$end-$start+1),true,512,JSON_THROW_ON_ERROR);
            if(!is_array($plan)||!is_array($plan["orders"]??null)){throw new RuntimeException("AI plan schema was invalid");}
            $this->lastError="";
            return $plan;
        }catch(Throwable $exception){
            $this->lastError="Invalid AI strategy response: ".$exception->getMessage();
            return null;
        }
    }

    public function shutdown():void{
        if($this->multi!==null&&$this->handle!==null){
            curl_multi_remove_handle($this->multi,$this->handle);
            curl_close($this->handle);
        }
        if($this->multi!==null){curl_multi_close($this->multi);}
        $this->multi=null;$this->handle=null;$this->inFlight=false;
    }

    private function extractText(array $response):string{
        if(isset($response["output_text"])&&is_string($response["output_text"])){return $response["output_text"];}
        $parts=[];
        foreach(($response["output"]??[]) as $item){
            foreach(($item["content"]??[]) as $content){if(isset($content["text"])&&is_string($content["text"])){$parts[]=$content["text"];}}
        }
        foreach(($response["steps"]??[]) as $step){
            foreach(($step["content"]??[]) as $content){if(isset($content["text"])&&is_string($content["text"])){$parts[]=$content["text"];}}
        }
        return implode("\n",$parts);
    }
}
