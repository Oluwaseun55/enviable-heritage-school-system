<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CbtLanOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        if (filter_var(env('CBT_LAN_ONLY', true), FILTER_VALIDATE_BOOLEAN) === false) {
            return $next($request);
        }

        $ip=$request->ip();
        if (!$this->isAllowedLanIp($ip)) {
            abort(403,'CBT assessments may only be started from the school local network.');
        }
        return $next($request);
    }

    private function isAllowedLanIp(string $ip): bool
    {
        $defaultNetworks=[
            '127.0.0.0/8',
            '10.0.0.0/8',
            '172.16.0.0/12',
            '192.168.0.0/16',
            '::1',
        ];
        $configured=trim((string)env('CBT_ALLOWED_NETWORKS',''));
        $networks=$configured!=='' ? array_filter(array_map('trim',explode(',',$configured))) : $defaultNetworks;
        if(in_array($ip,$networks,true)) return true;

        foreach($networks as $network){
            if(str_contains($network,'/')){
                if($this->ipMatchesCidr($ip,$network)) return true;
            }
        }
        return false;
    }

    private function ipMatchesCidr(string $ip,string $cidr): bool
    {
        [$subnet,$bits]=array_pad(explode('/',$cidr,2),2,null);
        if(!filter_var($ip,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4) || !filter_var($subnet,FILTER_VALIDATE_IP,FILTER_FLAG_IPV4)) return false;
        $prefix=$bits===null?32:(int)$bits;
        $ipLong=ip2long($ip);
        $subnetLong=ip2long($subnet);
        $mask=$prefix===0?0:(-1 << (32-$prefix));
        return (($ipLong & $mask) === ($subnetLong & $mask));
    }
}
