# AE: fetch a GitHub role file under the listing cap.
s#\$file\ \=\ \$this\-\>request_object\(\$url\,\ \(int\)ceil\(static\:\:MAX_FILE_BYTES\ \*\ 4\ \/\ 3\)\ \+\ 65536\)\;#\$file = \$this->request_object(\$url);#;
