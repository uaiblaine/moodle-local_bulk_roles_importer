# AZ: follow a Location with spaces.
s#\ \ \ \ \ \ \ \ if\ \(\$location\ \=\=\=\ \'\'\ \|\|\ preg_match\(\'\/\[\\x00\-\\x20\\x7F\]\/\'\,\ \$location\)\)\ \{#        if (\$location === '') {#;
