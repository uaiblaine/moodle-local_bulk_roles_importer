# J: store the preset name and description raw.
s{\$preset\[\$field\] = clean_param\(\(string\)\$preset\[\$field\], \$type\);}{\$preset[\$field] = (string)\$preset[\$field];};
