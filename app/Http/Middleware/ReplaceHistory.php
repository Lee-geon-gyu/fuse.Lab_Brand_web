<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * 폼을 스크립트로 보낸 요청(X-Replace-History, resources/js/lib/forms.js)의 이동 응답을 주소로만 알려 줌.
 * 브라우저가 지금 화면을 그 주소로 바꿔치기하므로 저장할 때마다 방문 기록이 쌓이지 않음. 플래시 메시지·검증 오류는 다음 요청에서 그대로 쓰임
 */
class ReplaceHistory
{
    public const HEADER = 'X-Replace-History';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->hasHeader(self::HEADER) || ! $response instanceof RedirectResponse) {
            return $response;
        }

        $json = new JsonResponse(['location' => $response->getTargetUrl()]);
        foreach ($response->headers->getCookies() as $cookie) {
            $json->headers->setCookie($cookie);
        }

        return $json;
    }
}
