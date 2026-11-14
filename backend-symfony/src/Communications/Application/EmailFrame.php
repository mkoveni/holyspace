<?php

declare(strict_types=1);

namespace App\Communications\Application;

use App\Communications\Domain\EmailBranding;
use Dom\HTMLDocument;

/**
 * Frames a sanitized email body with the configured header (logo or monogram, application name, tagline) and footer.
 * Table layout and inline styles only, so it renders the same in Gmail, Outlook and Apple Mail. The body is already
 * sanitized rich text; every branding value is escaped here.
 */
final readonly class EmailFrame
{
    private const string FONT = "-apple-system,'Segoe UI',Roboto,Helvetica,Arial,sans-serif";
    private const string SERIF = "Georgia,'Times New Roman',serif";

    private const array BODY_STYLES = [
        'p' => 'margin:0 0 18px;font-size:16px;line-height:1.7;color:#2B3A36;',
        'h2' => 'margin:0 0 16px;font-family:%SERIF%;font-size:26px;line-height:1.3;font-weight:normal;color:#14352C;',
        'h3' => 'margin:24px 0 12px;font-size:18px;line-height:1.4;font-weight:600;color:#14352C;',
        'ul' => 'margin:0 0 18px;padding-left:22px;font-size:16px;line-height:1.7;color:#2B3A36;',
        'ol' => 'margin:0 0 18px;padding-left:22px;font-size:16px;line-height:1.7;color:#2B3A36;',
        'li' => 'margin:0 0 6px;',
        'blockquote' => 'margin:20px 0;padding:6px 0 6px 18px;border-left:3px solid %ACCENT%;color:#4A5C57;font-style:italic;',
        'a' => 'color:%ACCENT%;font-weight:600;text-decoration:underline;',
    ];

    public function render(EmailBranding $brand, string $subject, string $bodyHtml): string
    {
        $accent = $brand->accentColor;
        $brandHeader = 'BRAND' === $brand->headerStyle;
        $headerBackground = $brandHeader ? $accent : '#FFFFFF';
        $nameColor = $brandHeader ? self::on($accent) : '#14352C';
        $mutedColor = $brandHeader ? self::mix($accent, self::on($accent), 0.78) : '#6B7C77';
        $name = self::e($brand->appName);

        $monogramBackground = $brandHeader ? self::mix($accent, self::on($accent), 0.2) : $accent;
        $mark = null !== $brand->logoUrl
            ? '<img src="'.self::e($brand->logoUrl).'" alt="'.$name.' logo" height="44" style="display:block;height:44px;max-width:120px;width:auto;border:0;outline:none;text-decoration:none;">'
            : '<table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr><td width="44" height="44" align="center" valign="middle" style="width:44px;height:44px;border-radius:12px;background-color:'.$monogramBackground.';font-family:'.self::SERIF.';font-size:22px;font-weight:bold;color:'.self::on($monogramBackground).';">'.self::e(mb_strtoupper(mb_substr($brand->appName, 0, 1))).'</td></tr></table>';
        $nameCell = '<td valign="middle" style="padding-left:14px;"><div style="font-family:'.self::SERIF.';font-size:21px;line-height:1.2;letter-spacing:0.3px;color:'.$nameColor.';">'.$name.'</div>'
            .(null !== $brand->tagline ? '<div style="margin-top:4px;font-size:11px;line-height:1.4;letter-spacing:1.4px;text-transform:uppercase;color:'.$mutedColor.';">'.self::e($brand->tagline).'</div>' : '').'</td>';
        $rule = $brandHeader ? '' : '<tr><td height="4" style="height:4px;line-height:4px;font-size:0;background-color:'.$accent.';">&nbsp;</td></tr>';
        $footer = null !== $brand->footerText
            ? '<p style="margin:0 0 10px;font-size:13px;line-height:1.6;color:#5F716C;">'.nl2br(self::e($brand->footerText), false).'</p>'
            : '';

        return '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="color-scheme" content="light"><meta name="supported-color-schemes" content="light"><title>'.self::e($subject).'</title></head>'
            .'<body style="margin:0;padding:0;background-color:#EEF2EF;-webkit-text-size-adjust:100%;">'
            .'<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="background-color:#EEF2EF;"><tr><td align="center" style="padding:32px 12px;">'
            .'<table role="presentation" width="600" cellpadding="0" cellspacing="0" border="0" style="width:100%;max-width:600px;background-color:#FFFFFF;border-radius:18px;overflow:hidden;border:1px solid #DCE5E0;font-family:'.self::FONT.';">'
            .'<tr><td style="background-color:'.$headerBackground.';padding:28px 36px;"><table role="presentation" cellpadding="0" cellspacing="0" border="0"><tr><td valign="middle">'.$mark.'</td>'.$nameCell.'</tr></table></td></tr>'.$rule
            .'<tr><td style="padding:40px 36px 20px;font-family:'.self::FONT.';">'.self::style($bodyHtml, $accent).'</td></tr>'
            .'<tr><td style="padding:0 36px;"><div style="height:1px;line-height:1px;font-size:0;background-color:#E4EBE7;">&nbsp;</div></td></tr>'
            .'<tr><td style="padding:22px 36px 30px;font-family:'.self::FONT.';">'.$footer
            .'<p style="margin:0;font-size:12px;line-height:1.6;color:#8A9893;">Sent with care by '.$name.'.</p></td></tr>'
            .'</table></td></tr></table></body></html>';
    }

    /** Gives each allowed element an inline style, since many mail clients ignore style sheets. */
    private static function style(string $html, string $accent): string
    {
        $document = HTMLDocument::createFromString('<body>'.$html.'</body>', \LIBXML_NOERROR);
        foreach (self::BODY_STYLES as $tag => $css) {
            foreach ($document->querySelectorAll($tag) as $element) {
                $element->setAttribute('style', str_replace(['%ACCENT%', '%SERIF%'], [$accent, self::SERIF], $css));
            }
        }
        foreach ($document->querySelectorAll('p:last-child') as $last) {
            if (null === $last->nextElementSibling && null === $last->parentElement?->nextElementSibling && 'BODY' === $last->parentElement?->tagName) {
                $last->setAttribute('style', str_replace('margin:0 0 18px;', 'margin:0 0 4px;', (string) $last->getAttribute('style')));
            }
        }

        return (string) $document->body?->innerHTML;
    }

    /** Readable text colour on a background: white on dark colours, deep green on light ones. */
    private static function on(string $hex): string
    {
        [$r, $g, $b] = self::rgb($hex);

        return (0.299 * $r + 0.587 * $g + 0.114 * $b) < 160 ? '#FFFFFF' : '#14352C';
    }

    /** `$foreground` blended over `$background` at `$alpha`, as a solid colour (Outlook ignores rgba). */
    private static function mix(string $background, string $foreground, float $alpha): string
    {
        $mixed = array_map(static fn (int $b, int $f): int => (int) round($b + ($f - $b) * $alpha), self::rgb($background), self::rgb($foreground));

        return vsprintf('#%02X%02X%02X', $mixed);
    }

    /** @return array{int, int, int} */
    private static function rgb(string $hex): array
    {
        return [(int) hexdec(substr($hex, 1, 2)), (int) hexdec(substr($hex, 3, 2)), (int) hexdec(substr($hex, 5, 2))];
    }

    private static function e(string $value): string
    {
        return htmlspecialchars($value, \ENT_QUOTES | \ENT_SUBSTITUTE, 'UTF-8');
    }
}
