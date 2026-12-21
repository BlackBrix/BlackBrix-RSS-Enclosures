<?php
/** @copyright Copyright (C) 2026 BlackBrix @license GPL-3.0-or-later */
namespace BlackBrix\Plugin\System\RssEnclosures\Service;
defined('_JEXEC') or die;

final class ImagePaths
{
    private const MIME = ['jpg'=>'image/jpeg','jpeg'=>'image/jpeg','png'=>'image/png','gif'=>'image/gif','webp'=>'image/webp'];
    private const BLOCK = ['administrator','api','cache','cli','components','includes','layouts','libraries','logs','modules','plugins','templates','tmp','language','_resized','_metadata'];
    private string $siteRoot;
    private string $webRoot;
    private array $baseParts;
    private array $allowed = [];
    private array $statuses = [];
    private array $galleryCache = [];
    private int $galleryBudget = 50000;
    public function __construct(string $root, private readonly string $origin, string $base, string $roots)
    {
        $this->siteRoot = rtrim(str_replace('\\','/',realpath($root) ?: throw new \RuntimeException('root')), '/');
        $this->baseParts = $base === '' ? [] : explode('/', trim($base, '/'));
        $this->baseParts = array_map('rawurldecode', $this->baseParts);
        foreach ($this->baseParts as $part) if (!$this->safePart($part)) throw new \RuntimeException('base');
        $this->webRoot = $this->siteRoot;
        // Parent URLs are usable only if the physical directory layout corresponds to the public URL layout.
        foreach (array_reverse($this->baseParts) as $part) {
            if (basename($this->webRoot) !== $part) { $this->webRoot = ''; break; }
            $this->webRoot = str_replace('\\','/',dirname($this->webRoot));
        }
        foreach (array_slice(preg_split('/\R/', $roots) ?: [], 0, 100) as $line) {
            $line = trim($line);
            if ($line === '') continue;
            $status = false;
            $reason = 'DIRECTORY_INVALID';
            try {
                if (str_starts_with($line, '/') || str_contains($line, ':')) throw new \RuntimeException('path');
                [$file] = $this->resolve($line, false);
                if ($file === $this->siteRoot || $file === $this->webRoot || str_starts_with($this->siteRoot, $file . '/')) throw new \RuntimeException('root');
                if (is_link($file)) throw new \RuntimeException('path');
                if (!file_exists($file)) $reason = 'DIRECTORY_MISSING';
                elseif (is_dir($file) && $this->physical($file)) {
                    $status = is_readable($file) && is_executable($file);
                    $reason = $status ? 'OK' : 'DIRECTORY_UNREADABLE';
                }
                if ($status) $this->allowed[] = $file;
            } catch (\Throwable) { /* Fail closed. */ }
            $this->statuses[] = ['path'=>$line, 'ok'=>$status, 'reason'=>$reason];
        }
    }
    public function statuses(): array { return $this->statuses; }
    private function safePart(string $part): bool
    {
        return $part !== '' && !str_starts_with($part, '.') && !preg_match('~[\x00-\x1f\x7f/\\\\:?#]~', $part)
            && !preg_match('/%[0-9a-f]{2}/i', $part) && preg_match('//u', $part) === 1;
    }
    private function physical(string $file): bool
    {
        $real = realpath($file);
        if ($real === false || str_replace('\\','/',$real) !== $file) return false;
        // Reject symlinks even when their target would remain within the allowlist.
        $part = $file;
        while (strlen($part) > strlen($this->siteRoot) || ($this->webRoot !== '' && strlen($part) > strlen($this->webRoot))) {
            if (is_link($part)) return false;
            $parent = str_replace('\\','/',dirname($part));
            if ($parent === $part) break;
            $part = $parent;
        }
        return true;
    }
    private function resolve(string $path, bool $urlInput): array
    {
        if ($path === '' || strlen($path)>2048 || preg_match('~[\x00-\x1f\x7f\\\\]~', $path) || str_starts_with($path,'//')) throw new \RuntimeException('path');
        if (preg_match('~^[a-z][a-z0-9+.-]*:~i', $path)) {
            if (!$urlInput || Url::origin($path) !== $this->origin) throw new \RuntimeException('path');
            $p = parse_url($path);
            if (!$p || isset($p['query']) || isset($p['fragment'])) throw new \RuntimeException('path');
            $path = $p['path'] ?? '';
        }
        if (strpbrk($path, '?#') !== false) throw new \RuntimeException('path');
        $absolute = str_starts_with($path, '/');
        $parts = $absolute ? [] : $this->baseParts;
        $leading = !$absolute;
        foreach (explode('/', $absolute ? substr($path,1) : $path) as $raw) {
            if ($raw === '' || ($raw === '.' && $leading)) continue;
            if ($raw === '..' && $leading && $parts) { array_pop($parts); continue; }
            $leading = false;
            $part = $urlInput ? rawurldecode($raw) : $raw;
            if (!$this->safePart($part) || in_array(strtolower($part), self::BLOCK, true)) throw new \RuntimeException('path');
            $parts[] = $part;
        }
        $n = count($this->baseParts);
        if (array_slice($parts,0,$n) === $this->baseParts) {
            $file = $this->siteRoot . '/' . implode('/',array_slice($parts,$n));
        } else {
            if ($this->webRoot === '') throw new \RuntimeException('path');
            $file = rtrim($this->webRoot,'/') . '/' . implode('/',$parts);
        }
        return [rtrim($file,'/'), $this->origin . '/' . implode('/',array_map('rawurlencode',$parts))];
    }
    /** Direct PDF links use the same explicitly public local roots as images. */
    public function pdf(string $input): ?string
    {
        [$path,$fragment]=array_pad(explode('#',trim($input),2),2,'');
        if (!preg_match('~\.pdf$~iD',$path) || str_starts_with($path,'/')
            || preg_match('~[:?<>]|%(?![\da-f]{2})~i',$path)
            || !preg_match('~^[a-z0-9_.,=+&%\-]*$~iD',$fragment)) return null;
        try {
            [$file,$url]=$this->resolve($path,true);
            foreach ($this->allowed as $dir) {
                if (!str_starts_with($file,$dir.'/')) continue;
                if (!$this->physical($file) || !is_file($file) || !is_readable($file)
                    || @file_get_contents($file,false,null,0,5)!=='%PDF-') return null;
                return $url.($fragment===''?'':'#'.$fragment);
            }
        } catch (\Throwable) { /* Unverified targets retain their label only. */ }
        return null;
    }

    public function image(string $path, bool $urlInput = true): ?array
    {
        try {
            [$file,$url] = $this->resolve($path, $urlInput);
            $allowed = false;
            foreach ($this->allowed as $dir) if (str_starts_with($file,$dir.'/')) { $allowed = true; break; }
            if (!$allowed || !$this->physical($file) || !is_file($file) || !is_readable($file)) return null;
            $mime = self::MIME[strtolower(pathinfo($file, PATHINFO_EXTENSION))] ?? null;
            if ($mime === null) return null;
            $size = @filesize($file);
            if (!$size || $size > 80*1024*1024) return null;
            $info = @getimagesize($file);
            if (!$info || ($info['mime'] ?? '') !== $mime || $info[0]<1 || $info[1]<1 || $info[0]*$info[1]>60000000) return null;
            if (class_exists(\finfo::class) && (new \finfo(FILEINFO_MIME_TYPE))->file($file) !== $mime) return null;
            return ['url'=>$url,'length'=>$size,'type'=>$mime];
        } catch (\Throwable) { return null; }
    }
    /** Missing only when the approved parent can be verified; denied files are not missing. */
    public function missing(string $path): bool
    {
        try {
            [$file] = $this->resolve($path, true);
            foreach ($this->allowed as $dir) {
                if (str_starts_with($file,$dir.'/') && $this->physical(dirname($file)) && is_dir(dirname($file)) && is_readable(dirname($file)) && is_executable(dirname($file))) {
                    return !file_exists($file) && !is_link($file);
                }
            }
        } catch (\Throwable) { /* Unproven. */ }
        return false;
    }
    /** First valid original in one explicitly approved directory, sorted before validating. */
    public function gallery(string $path, bool $urlInput, callable $report): ?array
    {
        try {
            [$dir,$url] = $this->resolve($path,$urlInput);
            if (array_key_exists($dir,$this->galleryCache)) return $this->galleryCache[$dir];
            $allowed = false;
            foreach ($this->allowed as $root) if ($dir===$root || str_starts_with($dir,$root.'/')) { $allowed=true; break; }
            if (!$allowed || !$this->physical($dir) || !is_dir($dir) || !is_readable($dir) || !is_executable($dir)) return null;
            $names=[]; $count=0;
            foreach (new \FilesystemIterator($dir,\FilesystemIterator::SKIP_DOTS) as $entry) {
                if (++$count>10000 || --$this->galleryBudget<0) { $report('GALLERY_LIMIT_EXCEEDED'); return $this->galleryCache[$dir]=null; }
                $name=$entry->getFilename();
                if (!$this->safePart($name) || $entry->isLink() || !$entry->isFile() || !isset(self::MIME[strtolower(pathinfo($name,PATHINFO_EXTENSION))])) continue;
                $names[]=$name;
            }
            usort($names,static fn($a,$b)=>strnatcasecmp($a,$b) ?: strcmp($a,$b));
            foreach ($names as $name) {
                $image=$this->image(rtrim($url,'/').'/'.rawurlencode($name));
                if ($image) return $this->galleryCache[$dir]=$image;
            }
            return $this->galleryCache[$dir]=null;
        } catch (\Throwable) { return null; }
    }
    public function url(string $path, bool $urlInput=true): ?string
    {
        try { return $this->resolve($path, $urlInput)[1]; } catch (\Throwable) { return null; }
    }
}
