<?php

namespace IBMCloud\Interfaces;

use IBMCloud\STT\SpeechToTextParams;

interface SpeechToTextInterface
{
    public function recognize(SpeechToTextParams $params): array;
}