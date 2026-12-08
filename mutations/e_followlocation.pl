# E: let \curl follow redirects itself.
s{.CURLOPT_FOLLOWLOCATION. => 0,}{'CURLOPT_FOLLOWLOCATION' => 1,};
