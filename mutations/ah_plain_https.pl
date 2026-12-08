# AH: accept any API URL.
s#\ \ \ \ \ \ \ \ \ \ \ \ \|\|\ preg_match\(\'\/\[\\x00\-\\x20\\x7F\]\/\'\,\ \$url\)\n\ \ \ \ \ \ \ \ \)\ \{\n#            || preg_match('/[\\x00-\\x20\\x7F]/', \$url)
        ) {
            return \$url;
#;
