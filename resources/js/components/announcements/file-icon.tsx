import { File, FileText, Image } from 'lucide-react';

export function fileIcon(name: string) {
    const ext = name.split('.').pop()?.toLowerCase() ?? '';
    if (['jpg', 'jpeg', 'png', 'gif', 'webp'].includes(ext))
        return <Image className="h-4 w-4" />;
    if (ext === 'pdf') return <FileText className="h-4 w-4" />;

    return <File className="h-4 w-4" />;
}
