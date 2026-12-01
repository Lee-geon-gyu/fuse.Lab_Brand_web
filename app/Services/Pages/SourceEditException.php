<?php

namespace App\Services\Pages;

use RuntimeException;

/** 소스 편집을 거부할 때 (메시지는 관리자 화면에 그대로 보임) */
class SourceEditException extends RuntimeException {}
