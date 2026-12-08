# AD: fetch a GitLab role file under the listing cap.
s#return\ \$this\-\>request\(\$url\,\ static\:\:MAX_FILE_BYTES\)\;#return \$this->request(\$url);#;
