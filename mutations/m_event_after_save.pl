# M: trigger role_updated before the role is saved, so it reports the old state.
s{\n(\s+)\$this->update_role_info\(\$roleid, \$preset\);\n}{\n$1\$this->trigger_role_updated(\$roleid);\n$1\$this->update_role_info(\$roleid, \$preset);\n};
s{(update_permissions\(\$roleid, \$preset\[.permissions.\] \?\? \[\], \$resetomitted\);)\n\s+\$this->trigger_role_updated\(\$roleid\);\n}{$1\n};
