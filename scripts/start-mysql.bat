@echo off
echo ===================================================================
echo Starting MySQL 8.4.9 LTS Server for Sistem Informasi TKIT Al-Kautsar
echo Port: 3306 ^| Config: D:\mysql8\my.ini ^| Data: D:\mysql8\data
echo ===================================================================
"D:\mysql8\PFiles64\MySQL\MySQL Server 8.4\bin\mysqld.exe" --defaults-file="D:\mysql8\my.ini" --console
