<?php

namespace Tests;

use Illuminate\Contracts\Auth\Authenticatable as UserContract;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * 가드를 지정하지 않은 actingAs()/be() 는 고객(web)·관리자(admin) 가드 모두에 로그인시킴.
     * 역할 확인은 admin·customer 미들웨어가 그대로 하므로 고객이 /admin 에, 관리자가 /my 에 들어가지는 못함.
     * 가드별 동작을 확인할 때는 actingAs($user, 'admin') 처럼 가드를 적음
     */
    public function be(UserContract $user, $guard = null)
    {
        if ($guard === null) {
            $this->app['auth']->guard('admin')->setUser($user);
        }

        return parent::be($user, $guard);
    }
}
