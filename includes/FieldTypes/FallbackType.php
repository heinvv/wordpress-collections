<?php

namespace CollectionsDashboard\FieldTypes;

/** Any type nothing else handles is treated as one line of text that may hold HTML. */
final class FallbackType extends BasicType {

	public function names(): array {
		return array();
	}
}
