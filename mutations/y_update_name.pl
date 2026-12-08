# Y: check the name on create only.
s{(\$this->validate_target_role\(\$roleid, \$preset\['shortname'\]\);)\n\s+\$this->require_free_role_name\(\$preset, \$roleid\);\n}{$1\n};
