# X: suggest a name without checking it is free.
s{for \(\$n = 2; \$DB->record_exists_select\('role', 'name = \? AND id <> \?', \[\$suggestion, \$roleid\]\); \$n\+\+\)}{for (\$n = 2; false; \$n++)};
