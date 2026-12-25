<?php

/**
 * This file is part of the package magicsunday/webtrees-module-base.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MagicSunday\Webtrees\ModuleBase\Support;

use Fisharebest\Webtrees\Date;
use Fisharebest\Webtrees\Date\AbstractCalendarDate;
use Fisharebest\Webtrees\I18N;

use function sprintf;
use function strtr;
use function trim;

/**
 * Formats a calendar date with the few format codes that the modules use, because webtrees 2.3 has no
 * AbstractCalendarDate::format() any more.
 */
final class CalendarText
{
    /**
     * @param string $format A text with %d, %j, %m, %n and %Y. The unknown parts of a date are left out.
     */
    public static function format(AbstractCalendarDate $date, string $format): string
    {
        if ($date->day() === 0) {
            $format = strtr($format, ['%d' => '', '%j' => '']);
        }

        if ($date->month() === 0) {
            $format = strtr($format, ['%m' => '', '%n' => '']);
        }

        if ($date->year() === 0) {
            $format = strtr($format, ['%Y' => '']);
        }

        return strtr(trim($format, ',. /-'), [
            '%d' => I18N::digits(sprintf('%02d', $date->day())),
            '%j' => I18N::digits($date->day()),
            '%m' => I18N::digits(sprintf('%02d', $date->month())),
            '%n' => I18N::digits($date->month()),
            '%Y' => $date->year() === 0 ? '' : Date::fromCalendarDate($date)->yearOnly()->display(),
        ]);
    }
}
