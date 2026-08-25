<?php

declare(strict_types=1);

namespace MonkeysLegion\Stripe\Currency;

/**
 * Supported Stripe currencies with their properties.
 *
 * Stripe uses the smallest currency unit (e.g., cents for USD).
 * This enum provides decimal places and symbols for each currency.
 */
enum Currency: string
{
    // Major currencies
    case USD = 'usd';
    case EUR = 'eur';
    case GBP = 'gbp';
    case JPY = 'jpy';
    case CAD = 'cad';
    case AUD = 'aud';
    case CHF = 'chf';
    case CNY = 'cny';
    case INR = 'inr';
    case BRL = 'brl';
    case MXN = 'mxn';
    case KRW = 'krw';
    case SEK = 'sek';
    case NOK = 'nok';
    case DKK = 'dkk';
    case PLN = 'pln';
    case CZK = 'czk';
    case HUF = 'huf';
    case RON = 'ron';
    case BGN = 'bgn';
    case RUB = 'rub';
    case TRY = 'try';
    case ZAR = 'zar';
    case SGD = 'sgd';
    case HKD = 'hkd';
    case TWD = 'twd';
    case THB = 'thb';
    case PHP = 'php';
    case IDR = 'idr';
    case VND = 'vnd';
    case NZD = 'nzd';
    case ILS = 'ils';
    case AED = 'aed';
    case SAR = 'sar';
    case KWD = 'kwd';
    case BHD = 'bhd';
    case OMR = 'omr';
    case EGP = 'egp';
    case NGN = 'ngn';
    case KES = 'kes';
    case GHS = 'ghs';
    case UGX = 'ugx';
    case PKR = 'pkr';
    case BDT = 'bdt';
    case LKR = 'lkr';
    case NPR = 'npr';
    case MMK = 'mmk';
    case KZT = 'kzt';
    case GEL = 'gel';
    case AMD = 'amd';
    case AZN = 'azn';
    case MNT = 'mnt';
    case LAK = 'lak';
    case KHR = 'KHR';
    case FJD = 'fjd';
    case TOP = 'top';
    case JMD = 'jmd';
    case TTD = 'ttd';
    case BSD = 'bsd';
    case BBD = 'bbd';
    case SRD = 'srd';
    case AWG = 'awg';
    case KYD = 'kyd';
    case BMD = 'bmd';
    case HNL = 'hnl';
    case NIO = 'nio';
    case GTQ = 'gtq';
    case BZD = 'bzd';
    case CRC = 'crc';
    case PAB = 'pab';
    case DOP = 'dop';
    case UYU = 'uyu';
    case CLP = 'clp';
    case ARS = 'ars';
    case PYG = 'pyg';
    case BOB = 'bob';
    case PEN = 'pen';
    case ETB = 'etb';
    case MUR = 'mur';
    case MWK = 'mwk';
    case ZWL = 'zwl';
    case RWF = 'rwf';
    case NAD = 'nad';
    case SZL = 'szl';
    case MOP = 'mop';
    case MDL = 'mdl';
    case ALL = 'all';
    case BAM = 'bam';
    case ISK = 'isk';
    case MKD = 'mkd';
    case RSD = 'rsd';
    case UAH = 'uah';
    case BYN = 'byn';
    case BIF = 'bif';
    case MGA = 'mga';
    case TND = 'tnd';

    /**
     * Get the number of decimal places for this currency.
     */
    public function decimalPlaces(): int
    {
        return match ($this) {
            // Zero-decimal currencies
            self::JPY, self::KRW, self::VND, self::CLP, self::ISK,
            self::UGX, self::RWF, self::BIF, self::MGA, self::PYG,
            self::KHR, self::LAK, self::MNT, self::MMK, self::IDR,
            => 0,

            // Three-decimal currencies
            self::BHD, self::KWD, self::OMR, self::TND,
            => 3,

            // Default: two-decimal currencies
            default => 2,
        };
    }

    /**
     * Get the currency symbol.
     */
    public function symbol(): string
    {
        return match ($this) {
            self::USD => '$',
            self::EUR => '€',
            self::GBP => '£',
            self::JPY => '¥',
            self::CAD => 'CA$',
            self::AUD => 'AU$',
            self::CHF => 'CHF',
            self::CNY => '¥',
            self::INR => '₹',
            self::BRL => 'R$',
            self::MXN => 'MX$',
            self::KRW => '₩',
            self::SEK => 'kr',
            self::NOK => 'kr',
            self::DKK => 'kr',
            self::PLN => 'zł',
            self::CZK => 'Kč',
            self::HUF => 'Ft',
            self::RON => 'lei',
            self::TRY => '₺',
            self::ZAR => 'R',
            self::SGD => 'S$',
            self::HKD => 'HK$',
            self::TWD => 'NT$',
            self::THB => '฿',
            self::PHP => '₱',
            self::IDR => 'Rp',
            self::VND => '₫',
            self::NZD => 'NZ$',
            self::ILS => '₪',
            self::AED => 'د.إ',
            self::SAR => '﷼',
            self::KWD => 'د.ك',
            self::BHD => '.د.ب',
            self::OMR => 'ر.ع.',
            self::EGP => 'E£',
            self::NGN => '₦',
            self::KES => 'KSh',
            self::GHS => 'GH₵',
            self::PKR => '₨',
            self::BDT => '৳',
            self::LKR => 'Rs',
            self::NPR => 'Rs',
            self::KZT => '₸',
            self::GEL => '₾',
            self::AMD => '֏',
            self::AZN => '₼',
            self::MNT => '₮',
            self::LAK => '₭',
            self::KHR => '៛',
            self::FJD => 'FJ$',
            self::TOP => 'T$',
            self::JMD => 'J$',
            self::TTD => 'TT$',
            self::BSD => 'B$',
            self::BBD => 'Bds$',
            self::SRD => 'SRD',
            self::AWG => 'Afl.',
            self::KYD => 'CI$',
            self::BMD => 'BD$',
            self::HNL => 'L',
            self::NIO => 'C$',
            self::GTQ => 'Q',
            self::BZD => 'BZ$',
            self::CRC => '₡',
            self::PAB => 'B/.',
            self::DOP => 'RD$',
            self::UYU => '$U',
            self::ARS => 'AR$',
            self::BOB => 'Bs',
            self::PEN => 'S/',
            self::ETB => 'Br',
            self::MUR => '₨',
            self::MWK => 'MK',
            self::ZWL => 'Z$',
            self::NAD => 'N$',
            self::SZL => 'E',
            self::MOP => 'MOP$',
            self::MDL => 'L',
            self::ALL => 'L',
            self::BAM => 'KM',
            self::RSD => 'din',
            self::UAH => '₴',
            self::BYN => 'Br',
            self::ISK => 'kr',
            self::MKD => 'ден',
            default => \strtoupper($this->value),
        };
    }

    /**
     * Convert the smallest currency unit (e.g., cents) to the display amount.
     *
     * @param int $amount The amount in smallest currency unit (e.g., 1000 = $10.00)
     * @return float The display amount (e.g., 10.00)
     */
    public function toDisplay(int $amount): float
    {
        $divisor = \pow(10, $this->decimalPlaces());
        return $amount / $divisor;
    }

    /**
     * Convert a display amount to the smallest currency unit.
     *
     * @param float $display The display amount (e.g., 10.00)
     * @return int The amount in smallest currency unit (e.g., 1000)
     */
    public function toAmount(float $display): int
    {
        $divisor = \pow(10, $this->decimalPlaces());
        return (int) \round($display * $divisor);
    }

    /**
     * Format the amount with symbol and proper decimal places.
     *
     * @param int $amount The amount in smallest currency unit
     * @return string Formatted string (e.g., "$10.00")
     */
    public function format(int $amount): string
    {
        $display = $this->toDisplay($amount);
        $decimals = $this->decimalPlaces();
        $formatted = \number_format($display, $decimals, '.', ',');

        return $this->symbol() . $formatted;
    }

    /**
     * Check if this is a zero-decimal currency.
     */
    public function isZeroDecimal(): bool
    {
        return $this->decimalPlaces() === 0;
    }

    /**
     * Check if this is a three-decimal currency.
     */
    public function isThreeDecimal(): bool
    {
        return $this->decimalPlaces() === 3;
    }

    /**
     * Get all supported currency codes.
     *
     * @return list<string>
     */
    public static function supportedCodes(): array
    {
        return \array_map(fn (Currency $c) => $c->value, self::cases());
    }
}
