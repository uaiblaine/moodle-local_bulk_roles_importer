# BD: read ZIP entries by name.
s#\ \ \ \ \ \ \ \ \$stream\ \=\ \$zip\-\>getStreamIndex\(\$index\)\;#        \$stream = \$zip->getStream(\$name);#;
