# W: accept a role name another role already has.
s{\n(\s+)if \(!\$other\) \{\n\s+return;\n\s+\}\n}{\n$1if (true) \{\n$1    return;\n$1\}\n};
