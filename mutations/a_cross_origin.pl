# A: follow a redirect to any origin.
s{return \(\$origin !== '' && \$origin === \$this->origin_of\(\$base\)\) \? \$location : '';}{return \$location;};
