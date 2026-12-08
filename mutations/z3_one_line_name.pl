# Z3: keep line breaks in a role name.
s{\$preset\['name'\] = trim\(preg_replace\('~\[\\r\\n\\t\\v\\f \]\+~', ' ', \$preset\['name'\]\)\);}{\$preset['name'] = \$preset['name'];};
