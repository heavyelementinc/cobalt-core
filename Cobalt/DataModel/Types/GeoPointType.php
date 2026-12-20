<?php

namespace Cobalt\DataModel\Types;

class GeoPointType extends ArrayType {
	public function getJSPropertyDetails(): array {
		return [
			'jsdoc' => 'Array<number>',
			'error' => json_encode('Expected numeric coordinates', JSON_THROW_ON_ERROR),
			'validation' => 'Array.isArray(__VALUE__) && __VALUE__.length >= 2 && __VALUE__.every(Number.isFinite)',
			'hydration' => '__VALUE__',
		];
	}
}