<?php

declare(strict_types=1);

namespace App\Communications\Domain;

/**
 * The look of the header and footer around every HTML email: the application name, an optional https logo and tagline,
 * an accent colour and a header style. Every value is validated here, so the layout can trust it.
 */
final readonly class EmailBranding
{
    public const array STYLES = ['BRAND', 'LIGHT'];

    public string $appName;
    public ?string $logoUrl;
    public ?string $tagline;
    public string $accentColor;
    public string $headerStyle;
    public ?string $footerText;

    public function __construct(
        ?string $appName,
        ?string $logoUrl,
        ?string $tagline,
        ?string $accentColor,
        ?string $headerStyle,
        ?string $footerText,
        public int $version = 0,
    ) {
        $this->appName = CommunicationRules::text($appName, 80);
        $this->logoUrl = self::optional($logoUrl, 500);
        $this->tagline = self::optional($tagline, 120);
        $this->footerText = self::optional($footerText, 500);
        if (null !== $this->logoUrl && (1 !== preg_match('#\Ahttps://[^\s"\'<>\\\\]+\z#i', $this->logoUrl) || false === filter_var($this->logoUrl, \FILTER_VALIDATE_URL))) {
            throw CommunicationException::invalid('Enter the logo as a full https:// image address.');
        }
        if (null === $accentColor || 1 !== preg_match('/\A#[0-9A-Fa-f]{6}\z/', $accentColor)) {
            throw CommunicationException::invalid('Choose the accent colour as a six-digit hex colour such as #1B6B55.');
        }
        $this->accentColor = strtoupper($accentColor);
        if (null === $headerStyle || !\in_array($headerStyle, self::STYLES, true)) {
            throw CommunicationException::invalid('Choose a header style of BRAND or LIGHT.');
        }
        $this->headerStyle = $headerStyle;
        foreach ([$this->appName, $this->tagline, $this->footerText] as $text) {
            if (null !== $text && 1 === preg_match('/[\x00-\x08\x0B\x0C\x0E-\x1F]/', $text)) {
                throw CommunicationException::invalid('Remove control characters from the header and footer text.');
            }
        }
    }

    public static function defaults(): self
    {
        return new self('OneChurch', null, 'Together, every day', '#1B6B55', 'BRAND', null);
    }

    private static function optional(?string $value, int $max): ?string
    {
        if (null === $value || '' === trim($value)) {
            return null;
        }

        return CommunicationRules::text($value, $max);
    }
}
