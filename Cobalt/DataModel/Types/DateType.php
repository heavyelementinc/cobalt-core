<?php

namespace Cobalt\DataModel\Types;

use Cobalt\DataModel\Attributes\JSPrototype;
use Cobalt\HTML\Field;
use DateTime;
use DateTimeZone;
use MongoDB\BSON\UTCDateTime;
use Override;
use TypeError;

/**
 * @property-read DateTime $value
 * @package Cobalt\DataModel\Types
 */
class DateType extends Generic {
    const FORMAT_W3C = \DateTimeInterface::W3C;
    const FORMAT_DT_LOCAL = DATETIME_LOCAL_FORMAT;
    const FORMAT_INPUT = "Y-m-d";
    const DATE = "Y-m-d";
    const TIME = "H:i";
    const FORMAT_RFC3339 = 'c';
    const FORMAT_ISO = 'c';
    const FORMAT_DEFAULT = 'm/d/Y';
    const FORMAT_VERBOSE = "l, F jS Y g:i A";
    const FORMAT_NO_DOW = "F jS Y g:i A";
    const FORMAT_LONG = "l, F jS Y";
    const FORMAT_12_HOUR = "g:i a";
    const FORMAT_24_HOUR = "H:i";
    const FORMAT_SECONDS = "g:i:s A";
    
    /** @var DateTime $value */
    protected mixed $value;
    
    #[Override]
    public function serialize(int $mode = self::SERIALIZE_MODE_ALL_FIELDS) {
        if($this->directives->nullable->value && !$this->value) return null;
        return new UTCDateTime($this->getValue());
    }

    #[Override]
    public function setValue($mixed): void {
        if(is_null($mixed)) {
            if($this->directives?->nullable?->value == false) {
                throw new TypeError("Not a nullable field");
            }
            $this->value = null;
            return;
        }
        if($mixed instanceof UTCDateTime) $mixed = $mixed->toDateTime();
        if(is_string($mixed)) $mixed = new DateTime($mixed);
        // if($mixed instanceof DateTime)
        $this->value = $mixed;
        if(!$mixed) return;
        if(!isset($this->value)) return;
        $this->value->setTimezone(new DateTimeZone($_SESSION['timezone'] ?? config()['timezone']));
    }

    #[Override]
    public function filter(mixed $toValidate, mixed $raw): mixed {
        if(!$toValidate && $this->directives->nullable->value) return null;
        if($toValidate instanceof UTCDateTime) $toValidate = $toValidate->toDateTime();
        if(is_string($toValidate)) return new DateTime($toValidate);
        if($toValidate instanceof DateTime) return $toValidate;
        $this->filterResult->addIssue($this,"Failed to evaluate ".gettype($toValidate)." as valid DateTime");
        return $toValidate;
    }

    public function isBefore($toValidate, DateType $comparison) {
        return $this->getValue() < $comparison->getValue();
    }
    
    public function isAfter($toValidate, DateType $comparison) {
        return $this->getValue() > $comparison->getValue();
    }

    public function toDateTime():DateTime {
        if(!isset($this->value)) $this->value = new DateTime();
        return $this->value;
    }

    static public function fromDateTime(?DateTime $date):self {
        $dt = new DateType();
        $dt->setValue($date);
        return $dt;
    }

    public function format(string $format = self::FORMAT_DT_LOCAL):string {
        $value = $this->getValue();
        if(!$value) return "";
        return $value->format($format);
    }

    const TYPE_DATE = "date";
    const TYPE_DATETIME_LOCAL = "datetime-local";
    const TYPE_TIME = "time";
    function field(?string $tag = null, ?string $type = null, array $misc = []):Field {
        $type = $type ?? $this->directives?->field->inputType ?? 'date';
        $field = parent::field($tag, $type, $misc);
        switch(strtolower($type)) {
            case self::TYPE_DATE:
                $field->setValue($this->format(self::FORMAT_INPUT));
                break;
            case self::TYPE_DATETIME_LOCAL:
                $field->setValue($this->format(self::FORMAT_W3C));
                break;
            case self::TYPE_TIME:
                $field->setValue($this->format(self::FORMAT_24_HOUR));
                break;

        }
        return $field;
    }

    #[Override]
    public function getJSPropertyDetails(): array {
        return [
            'jsdoc' => 'Date',
            'error' => json_encode('Expected a Date or serialized PHP DateTime value', JSON_THROW_ON_ERROR),
            'validation' => '__VALUE__ instanceof Date || typeof __VALUE__ === "string" || (__VALUE__ !== null && typeof __VALUE__ === "object" && typeof __VALUE__.date === "string")',
            'hydration' => '__cobaltHydrateDate(__VALUE__)',
            'helpers' => [
                '__cobaltHydrateDate' => <<<'JS'
function __cobaltHydrateDate(value) {
    if (value instanceof Date) return value;

    if (typeof value === "string") {
        const parsedDate = new Date(value);
        if (Number.isNaN(parsedDate.getTime())) throw new TypeError("Invalid date value");
        return parsedDate;
    }

    if (value === null || typeof value !== "object" || typeof value.date !== "string") {
        throw new TypeError("Expected a Date or serialized PHP DateTime value");
    }

    const match = /^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2}):(\d{2})(?:\.(\d+))?$/.exec(value.date);
    if (!match) throw new TypeError("Invalid serialized date value");

    const [, year, month, day, hour, minute, second, fraction = "0"] = match;
    const wallTime = Date.UTC(Number(year), Number(month) - 1, Number(day), Number(hour), Number(minute), Number(second), Number((fraction + "000").slice(0, 3)));
    const timeZone = value.timezone || "UTC";
    const offset = /^([+-])(\d{2}):?(\d{2})$/.exec(timeZone);
    if (offset) {
        const offsetMinutes = (Number(offset[2]) * 60 + Number(offset[3])) * (offset[1] === "+" ? 1 : -1);
        const parsedDate = new Date(wallTime - offsetMinutes * 60_000);
        parsedDate.timeZone = timeZone;
        return parsedDate;
    }

    const formatter = new Intl.DateTimeFormat("en-US", {
        timeZone,
        year: "numeric",
        month: "2-digit",
        day: "2-digit",
        hour: "2-digit",
        minute: "2-digit",
        second: "2-digit",
        hourCycle: "h23"
    });
    const localAsUtc = timestamp => {
        const parts = Object.fromEntries(
            formatter.formatToParts(new Date(timestamp))
                .filter(part => part.type !== "literal")
                .map(part => [part.type, Number(part.value)])
        );
        return Date.UTC(parts.year, parts.month - 1, parts.day, parts.hour, parts.minute, parts.second, new Date(timestamp).getUTCMilliseconds());
    };

    let timestamp = wallTime;
    for (let attempt = 0; attempt < 3; attempt++) timestamp = wallTime - (localAsUtc(timestamp) - timestamp);

    const parsedDate = new Date(timestamp);
    parsedDate.timeZone = timeZone;
    return parsedDate;
}
JS
            ],
        ];
    }
}