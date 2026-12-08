# ZB: reset omitted overrides even when the preset has no permissions section.
s{\$resetomitted = self::resets_omitted_capabilities\(\) && self::has_permissions_section\(\$xml\);}{\$resetomitted = self::resets_omitted_capabilities();};
