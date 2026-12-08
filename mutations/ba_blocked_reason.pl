# BA: read the error only with an errno.
s#\ \ \ \ \ \ \ \ \$error\ \=\ trim\(log_text\:\:one_line\(\(string\)\$curl\-\>error\)\)\;\n#        \$error = \$curl->get_errno() ? trim(log_text::one_line((string)\$curl->error)) : '';
#;
