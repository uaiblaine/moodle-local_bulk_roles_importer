# ZI: unassign an override of a capability no longer defined.
s{if \(!array_key_exists\(\$capability, \$permissions\) && array_key_exists\(\$capability, \$definedcapabilities\)\) \{}{if (!array_key_exists(\$capability, \$permissions)) \{};
