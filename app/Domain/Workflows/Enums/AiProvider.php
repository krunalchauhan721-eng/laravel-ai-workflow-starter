<?php

namespace App\Domain\Workflows\Enums;

enum AiProvider: string
{
    case Sandbox = 'sandbox';
    case OpenAI = 'openai';
    case Gemini = 'gemini';
}
