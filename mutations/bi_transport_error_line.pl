# BI: report a transport error as libcurl wrote it.
s#\ \ \ \ \ \ \ \ \$error\ \=\ trim\(log_text\:\:one_line\(\(string\)\$curl\-\>error\)\)\;#        \$error = (string)\$curl->error;#;
