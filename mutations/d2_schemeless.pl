# D2: send a URL saved without a scheme as it is, which libcurl asks over http.
s{\$url = 'https://' \. \$url;}{// No scheme added.};
