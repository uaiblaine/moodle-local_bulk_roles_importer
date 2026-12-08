# ZD: reset every override, the ones the preset names included.
s{if \(!array_key_exists\(\$capability, \$permissions\) && array_key_exists\(\$capability, \$definedcapabilities\)\) \{}{if (array_key_exists(\$capability, \$definedcapabilities)) \{};
