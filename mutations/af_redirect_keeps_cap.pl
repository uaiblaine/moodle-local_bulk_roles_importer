# AF: drop the cap on a redirect hop.
s#\ \ \ \ \ \ \ \ \ \ \ \ \$url\ \=\ \$target\;\n\ \ \ \ \ \ \ \ \ \ \ \ \$response\ \=\ \$this\-\>http_get\(\$url\,\ \$maxbytes\)\;#            \$url = \$target;
            \$response = \$this->http_get(\$url);#;
