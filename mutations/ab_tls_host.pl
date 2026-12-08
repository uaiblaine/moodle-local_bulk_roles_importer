# AB: leave the certificate host name unchecked.
s#\'CURLOPT_SSL_VERIFYHOST\'\ \=\>\ 2\,#'CURLOPT_SSL_VERIFYHOST' => 0,#;
