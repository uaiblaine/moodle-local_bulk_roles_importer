# AY: log the query string of an endpoint.
s#\ \ \ \ \ \ \ \ return\ \(string\)\(parse_url\(\$url\,\ PHP_URL_PATH\)\ \?\?\ \'\'\)\;#        return (string)(parse_url(\$url, PHP_URL_PATH) ?? '') . '?' . (string)parse_url(\$url, PHP_URL_QUERY);#;
