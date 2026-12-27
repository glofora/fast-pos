<?php

namespace App\Support;

final class FastPosInfo
{
    public const DESCRIPTION = 'FastPOS is a browser-based point of sale for retail stores. Manage checkout, inventory, cashier shifts, digital receipts and sales reports.';

    public const EMAIL = 'info@glofora.com';

    public const LINKS = [
        'Product tour' => 'https://glofora.com/fastpos.php',
        'About' => 'https://glofora.com/about-us.php',
        'Contact' => 'https://glofora.com/contact-us.php',
        'Terms' => 'https://glofora.com/terms-and-conditions.php',
        'Privacy' => 'https://glofora.com/privacy-policy.php',
    ];

    public const SETUP = 'https://github.com/glofora/fast-pos#self-hosting';

    public const PRICING = 'Run open-source FastPOS on your own server for free. Talk to Glofora about your store for help with cloud hosting and extra storage.';

    public static function markdown(): string
    {
        $links = [
            'Sign in' => url('/login'),
            'Register a store' => url('/register-store'),
            'Hosting options' => url('/pricing'),
            'User guide' => url('/docs'),
            'Self-hosting guide' => self::SETUP,
            ...self::LINKS,
            'Email Glofora' => 'mailto:'.self::EMAIL,
        ];

        $text = "# FastPOS\n\n> ".self::DESCRIPTION."\n\n".self::PRICING."\n\n## Links\n\n";
        foreach ($links as $label => $href) {
            $text .= "- [$label]($href)\n";
        }

        return $text;
    }

    public static function schema(): array
    {
        $publisher = 'https://glofora.com/#organization';

        return [
            '@context' => 'https://schema.org',
            '@graph' => [
                [
                    '@type' => 'Organization',
                    '@id' => $publisher,
                    'name' => 'Glofora Solutions',
                    'alternateName' => 'Glofora',
                    'url' => 'https://glofora.com/',
                    'email' => self::EMAIL,
                    'sameAs' => [
                        'https://github.com/glofora',
                        'https://www.linkedin.com/in/glofora',
                        'https://www.facebook.com/gloforahq',
                        'https://www.instagram.com/gloforahq',
                    ],
                ],
                [
                    '@type' => 'WebSite',
                    'name' => 'FastPOS',
                    'url' => url('/'),
                    'publisher' => ['@id' => $publisher],
                    'about' => ['@id' => url('/').'#app'],
                ],
                [
                    '@type' => 'WebApplication',
                    '@id' => url('/').'#app',
                    'name' => 'FastPOS',
                    'description' => self::DESCRIPTION,
                    'applicationCategory' => 'BusinessApplication',
                    'operatingSystem' => 'Web browser',
                    'url' => url('/'),
                    'publisher' => ['@id' => $publisher],
                    'installUrl' => self::SETUP,
                ],
            ],
        ];
    }

    public static function tool(): array
    {
        return [
            'name' => 'fastpos_public_info',
            'description' => 'Get public FastPOS features, hosting options, registration and support links. No access to store records.',
            'inputSchema' => ['type' => 'object', 'properties' => (object) [], 'additionalProperties' => false],
            'annotations' => ['readOnlyHint' => true, 'openWorldHint' => false],
        ];
    }
}
