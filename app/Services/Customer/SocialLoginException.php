<?php

namespace App\Services\Customer;

use RuntimeException;

/** 간편 로그인을 이어갈 수 없는 이유 (메시지는 그대로 고객에게 보임) */
class SocialLoginException extends RuntimeException {}
