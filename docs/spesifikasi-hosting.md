login as: icblankc
Authenticating with public key ""
Passphrase for key "":
[icblankc@stelle ~]$ clear
[icblankc@stelle ~]$ php -v
PHP 8.4.28 (cli) (built: Nov 19 2026 04:42:16) (NTS)
Copyright (c) The PHP Group
Zend Engine v4.4.28, Copyright (c) Zend Technologies
[icblankc@stelle ~]$ [icblankc@stelle ~]$ php -m
[PHP Modules]
bcmath
bz2
calendar
clos_ssa
Core
ctype
curl
date
dom
exif
fileinfo
filter
ftp
gd
gettext
gmp
hash
i360
iconv
imap
intl
ionCube Loader
json
libxml
mbstring
mysqli
mysqlnd
openssl
pcntl
pcre
PDO
pdo_mysql
pdo_sqlite
Phar
posix
random
readline
Reflection
session
shmop
SimpleXML
soap
sodium
SPL
sqlite3
standard
tidy
timezonedb
tokenizer
xml
xmlreader
xmlwriter
xsl
zip
zlib

[Zend Modules]
the ionCube PHP Loader

[icblankc@stelle ~]$ php --ini
Configuration File (php.ini) Path: /opt/alt/php82/etc
Loaded Configuration File:         /opt/alt/php82/etc/php.ini
Scan for additional .ini files in: /opt/alt/php82/link/conf
Additional .ini files parsed:      /opt/alt/php82/link/conf/alt_php.ini,
/opt/alt/php82/link/conf/clos_ssa.ini

[icblankc@stelle ~]$
[icblankc@stelle ~]$ php -i | grep open_basedir
open_basedir => no value => no value
[icblankc@stelle ~]$ php -i | grep -E 'upload_max_filesize
>
> ^C
[icblankc@stelle ~]$ clear
[icblankc@stelle ~]$ php -i | grep open_basedir
open_basedir => no value => no value
[icblankc@stelle ~]$ `php -i | grep -E 'upload_max_filesize
> ^C
[icblankc@stelle ~]$ composer --version
Composer version 2.8.12 2025-09-19 13:41:59
PHP version 8.2.36 (/opt/alt/php82/usr/bin/php)
Run the "diagnose" command to get more detailed diagnostics output.
[icblankc@stelle ~]$ mysql --version
mysql  Ver 15.1 Distrib 10.11.19-MariaDB, for Linux (x86_64) using readline 5.1
[icblankc@stelle ~]$ crontab -l
MAILTO=""
SHELL="/bin/bash"
* * * * * /usr/local/bin/ea-php82 /home/icblankc/jejimpit/artisan schedule:run >> /dev/null 2>&1
*/2 * * * * /usr/local/bin/ea-php82 /home/icblankc/jejimpit/artisan queue:work --once --tries=3 >> /home/icblankc/jejimpit/storage/logs/queue.log 2>&1
[icblankc@stelle ~]$ df -h
Filesystem      Size  Used Avail Use% Mounted on
/dev/vda1       576G  328G  219G  60% /
tmpfs            18G  1.7G   16G  10% /run/dbus
tmpfs            18G     0   18G   0% /dev/shm
[icblankc@stelle ~]$ ls -la ~ dan ls -la public_html
ls: cannot access 'dan': No such file or directory
ls: cannot access 'ls': No such file or directory
/home/icblankc:
total 248
drwx--x--x 43 icblankc icblankc  4096 Dec  2 14:21 .
drwxr-xr-x  3 root     nobody    4096 May 13  2025 ..
-rw-------  1 icblankc icblankc 35962 Dec  2 14:24 .bash_history
-rw-r--r--  1 icblankc icblankc    18 May  7  2025 .bash_logout
-rw-r--r--  1 icblankc icblankc   141 May  7  2025 .bash_profile
-rw-r--r--  1 icblankc icblankc   376 May  7  2025 .bashrc
drwxrwx--x  5 icblankc icblankc  4096 May 13  2025 .cagefs
drwx------  6 icblankc icblankc  4096 Jun 14  2025 .caldav
drwxr-xr-x  2 icblankc icblankc  4096 Nov 21 09:51 .cl.selector
drwx------  2 icblankc icblankc  4096 May 17  2025 .clwpos
drwxrwxr-x  3 icblankc icblankc  4096 Jun 16  2025 .composer
drwx------  4 icblankc icblankc  4096 Oct 24  2025 .config
drwx------  8 icblankc icblankc  4096 Dec  2 08:30 .cpanel
-rw-r--r--  1 icblankc icblankc   139 May  7  2025 .gemrc
drwxr-x---  2 icblankc nobody    4096 May  7  2025 .htpasswds
-rw-r--r--  1 icblankc icblankc   106 May  7  2025 .imunify_patch_id
drwxr-xr-x  2 icblankc icblankc  4096 Jun  5  2025 .koality
-rw-------  1 icblankc icblankc   578 Nov 26 20:39 .lastlogin
-rw-r--r--  1 icblankc icblankc   102 May  7  2025 .myimunify_id
drwxr-xr-x  4 icblankc icblankc  4096 Sep  5  2025 .npm
-rw-r--r--  1 icblankc icblankc   579 Jul 21  2025 .pearrc
drwx------  2 icblankc icblankc  4096 Jul  5  2025 .putty
drwxr-xr-x  2 icblankc icblankc  4096 Nov 24 08:05 .razor
drwx--x--x  5 icblankc icblankc  4096 May  7  2025 .softaculous
drwx------  2 icblankc icblankc  4096 May 25  2026 .spamassassin
-rw-r--r--  1 icblankc icblankc     0 May  7  2025 .spamassassinboxenable
-rw-r--r--  1 icblankc icblankc     0 May  7  2025 .spamassassinenable
drwx------  3 icblankc icblankc  4096 Nov 26 20:05 .ssh
drwx------  2 icblankc icblankc  4096 Sep  7  2025 .trash
-rw-------  1 icblankc icblankc   684 May  8  2025 .wp-toolkit-identifier
lrwxrwxrwx  1 icblankc icblankc    34 May  7  2025 access-logs -> /etc/apache2/logs/domlogs/icblankc
drwxr-x--- 14 icblankc nobody    4096 Jun 25  2025 adment
drwxr-x--- 13 icblankc nobody    4096 Jun 15  2025 auth_siesde
drwxr-xr-x  9 icblankc nobody    4096 Jan 28  2026 bantuan
drwxr-xr-x  2 icblankc icblankc  4096 May 17  2025 bin
-rw-r--r--  1 icblankc icblankc  2512 Nov 26 20:15 error_log
drwxr-x---  5 icblankc mail      4096 Dec  2 03:36 etc
drwxr-x---  4 icblankc nobody    4096 Sep 22  2025 jblabs.sinaucms.web.id
drwxrwxr-x 15 icblankc icblankc  4096 May  1  2026 jejimpit
drwxr-x---  4 icblankc nobody    4096 Sep 16  2025 jimpitan.remaked.web.id
drwx------  3 icblankc icblankc  4096 Dec 27  2025 logs
drwxrws---  2 nobody   icblankc  4096 Jun 15  2025 lscache
drwx------  2 icblankc icblankc  4096 Sep  7  2025 lscmData
drwxr-x--x 14 icblankc icblankc  4096 Jun 14  2025 mail
drwxr-xr-x  2 icblankc icblankc  4096 Sep  7  2025 nodevenv
drwxr-x---  4 icblankc nobody    4096 Sep 21  2025 photos.sinaucms.web.id
drwxr-xr-x  8 icblankc icblankc  4096 May 17  2025 php
drwxr-x---  3 icblankc icblankc  4096 May  7  2025 public_ftp
drwxr-x--- 30 icblankc nobody    4096 Nov 28 03:23 public_html
drwxr-x---  3 icblankc nobody    4096 Oct 19 09:40 publick_html
drwxr-x--- 17 icblankc nobody    4096 May  7  2026 sekolahku
drwxr-x--- 14 icblankc nobody    4096 Jun 16  2025 siesde
drwxr-x--- 17 icblankc nobody    4096 Oct 26  2025 sinaucms
drwxr-xr-x  5 icblankc icblankc  4096 Nov 19 20:22 ssl
drwxr-x---  4 icblankc nobody    4096 Feb 21  2026 strava.jimbling.my.id
drwxr-x---  4 icblankc nobody    4096 Feb 21  2026 strava.sinaucms.web.id
drwxr-xr-x  8 icblankc icblankc  4096 Sep 17 17:04 tmp
lrwxrwxrwx  1 icblankc icblankc    11 May  7  2025 www -> public_html

public_html:
total 184
drwxr-x--- 30 icblankc nobody    4096 Nov 28 03:23 .
drwx--x--x 43 icblankc icblankc  4096 Dec  2 14:21 ..
-rw-r--r--  1 icblankc icblankc   871 Nov 28 03:23 .htaccess
drwxr-xr-x  3 icblankc icblankc  4096 Jul 17  2025 .well-known
drwxr-x---  5 icblankc nobody    4096 May  1  2026 auth.sinaucms.web.id
drwxr-x---  7 icblankc nobody    4096 Nov 28 03:23 bantuan.sdnkedungrejo.sch.id
drwxr-x---  5 icblankc nobody    4096 May  6  2026 casa.sinaucms.web.id
drwxr-xr-x  3 icblankc icblankc  4096 May  6  2026 cgi-bin
drwxr-x---  5 icblankc nobody    4096 May  6  2026 coba.remaked.web.id
drwxr-x---  5 icblankc nobody    4096 May  6  2026 dapodik.sinaucms.web.id
drwxr-x---  5 icblankc nobody    4096 May  6  2026 drive.sinaucms.web.id
-rw-r--r--  1 icblankc icblankc 42116 Jul 21  2025 error_log
-rw-r--r--  1 icblankc icblankc     0 Jun 20  2024 favicon.ico
-rw-r--r--  1 icblankc icblankc     0 Apr  5  2026 google7cbe8ec413192e2a.html
-rw-r--r--  1 icblankc icblankc    53 Jun 11  2025 googlecf7635aa61f2541f.html
drwxr-xr-x  4 icblankc icblankc  4096 May  6  2026 images
-rw-r--r--  1 icblankc icblankc   730 Jun  9  2025 index.php
drwxr-xr-x  3 icblankc icblankc  4096 May  6  2026 jgate
drwxr-x---  5 icblankc nobody    4096 May  6  2026 jiflix.sinaucms.web.id
drwxr-x---  5 icblankc nobody    4096 May  6  2026 jiget.sinaucms.web.id
drwxr-x---  5 icblankc nobody    4096 May  6  2026 jihomelabs.my.id
drwxr-x---  4 icblankc nobody    4096 May  6  2026 jimbling.my.id
drwxr-xr-x  3 icblankc icblankc  4096 May  6  2026 jimpitan.remaked.web.id
drwxr-x---  8 icblankc nobody    4096 May  6  2026 jimpitan.sinaucms.web.id
drwxr-xr-x  9 icblankc icblankc  4096 May  6  2026 lte
drwxr-xr-x  4 icblankc icblankc  4096 May  6  2026 modules
drwxr-xr-x  3 icblankc icblankc  4096 May  6  2026 node
drwxr-x---  5 icblankc nobody    4096 May  6  2026 remaked.web.id
-rw-r--r--  1 icblankc icblankc    24 Jun 20  2024 robots.txt
drwxr-x---  7 icblankc nobody    4096 May  6  2026 siesde.sinaucms.web.id
drwxr-x--- 79 icblankc nobody    4096 Jul 17 09:48 sinaucms.web.id
drwxr-x---  3 icblankc nobody    4096 Oct 19 09:42 sinauplus.web.id
drwxr-x---  5 icblankc nobody    4096 May  6  2026 ssh.sinaucms.web.id
lrwxrwxrwx  1 icblankc icblankc    43 Jun  8  2025 storage -> /home/icblankc/sekolahku/storage/app/public
drwxr-xr-x  6 icblankc icblankc  4096 May  6  2026 themes
drwxr-x---  5 icblankc nobody    4096 May  6  2026 wapi.sinaucms.web.id
drwxr-x---  4 icblankc nobody    4096 Nov 28 03:23 web.sdnkedungrejo.sch.id
drwxr-x---  8 icblankc nobody    4096 May  6  2026 web.sinaucms.web.id
[icblankc@stelle ~]$
[icblankc@stelle ~]$ ln -s /home/user/siskedo/public ~/public_html/siskedo
[icblankc@stelle ~]$ php -r "echo function_exists('exec') ? 'exec ON' : 'exec OFF';"
exec ON[icblankc@stelle ~]$ openssl version
OpenSSL 1.1.1k  FIPS 25 Mar 2021
[icblankc@stelle ~]$
