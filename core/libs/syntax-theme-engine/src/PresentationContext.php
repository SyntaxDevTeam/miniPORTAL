<?php

declare(strict_types=1);

namespace SyntaxTheme;

enum PresentationContext: string
{
    case Public = 'public';
    case Admin = 'admin';
}
