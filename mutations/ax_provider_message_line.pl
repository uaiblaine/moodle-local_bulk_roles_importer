# AX: keep line breaks in a provider message.
s#\ \ \ \ \ \ \ \ \$message\ \=\ trim\(log_text\:\:one_line\(clean_param\(\$message\,\ PARAM_NOTAGS\)\)\)\;#        \$message = clean_param(\$message, PARAM_NOTAGS);#;
