# AC: wait for a body announced over the cap.
s#\$toolarge\ \=\ \$toolarge\ \|\|\ \$downloadtotal\ \>\ \$maxbytes\ \|\|\ \$downloaded\ \>\ \$maxbytes\;#\$toolarge = \$toolarge || \$downloaded > \$maxbytes;#;
