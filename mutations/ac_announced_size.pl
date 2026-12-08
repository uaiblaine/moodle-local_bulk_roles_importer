# AC: wait for a body announced over the cap.
s#\$toolarge\ \=\ \(\$downloadtotal\ \>\ \$maxbytes\ \|\|\ \$downloaded\ \>\ \$maxbytes\)\;#\$toolarge = (\$downloaded > \$maxbytes);#;
