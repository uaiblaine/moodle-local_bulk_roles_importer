# Q: let unchanged files claim their shortname only when the loop reaches them, so order decides.
s{\n\s+foreach \(\$roles as \$role\) \{\n\s+if \(!empty\(\$role->unchanged\)\) \{\n\s+\$seen\[role_manager::normalise_shortname\(\(string\)\$role->shortname\)\] = true;\n\s+\}\n\s+\}\n}{\n};
s{(\$role->needupdate = false;\n\s+if \(!empty\(\$role->unchanged\)\) \{\n)}{$1                \$seen[role_manager::normalise_shortname((string)\$role->shortname)] = true;\n};
