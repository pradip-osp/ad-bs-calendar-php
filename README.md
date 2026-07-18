# AD BS Calendar PHP

Small PHP/Laravel Composer package for AD and BS date conversion. The conversion uses the same `bs.json` lookup table as `calendar/ad-bs-calendar-react`.

## Install locally

Add this repository path to your Laravel app or PHP project:

```json
{
    "repositories": [
        {
            "type": "path",
            "url": "calendar/ad-bs-calendar-php"
        }
    ],
    "require": {
        "pradip/ad-bs-calendar": "*"
    }
}
```

Then run:

```bash
composer update pradip/ad-bs-calendar
```

## Usage

```php
use Pradip\AdBsCalendar\DateConverter;

DateConverter::adToBs('2023-04-14'); // 2080-01-01
DateConverter::bsToAd('2080-01-01'); // 2023-04-14

DateConverter::adToBs('2023-04-14', 'MMMM YYYY DD');
DateConverter::adToBs('2023-04-14', 'MMMM YYYY DD', DateConverter::LANG_NE);
```

Supported format tokens are `YYYY`, `MM`, `DD`, and `MMMM`.

## Supported Range

The bundled data covers BS years `2000` through `2100`, equivalent to AD dates from `1943-04-14` through `2044-04-13`.
