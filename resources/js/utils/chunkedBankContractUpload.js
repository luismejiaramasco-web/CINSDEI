const CHUNK_SIZE = 10 * 1024 * 1024; // 10 MB por bloque (compatible con Cloudflare 100 MB y Nginx/PHP)

const makeUploadId = () =>
    `${Date.now().toString(36)}_${Math.random().toString(36).slice(2, 12)}`;

/**
 * Sube uno o varios contratos (PDF/Word hasta 5 GB) en bloques de 10 MB.
 * Reporta progreso global (0-100) y devuelve la respuesta final del servidor.
 */
export async function uploadBankContractsChunked({ url, files, onProgress }) {
    const totalBytes = files.reduce((acc, f) => acc + (f.size || 0), 0) || 1;
    let uploadedBeforeCurrent = 0;
    let lastData = null;

    for (const file of files) {
        const uploadId = makeUploadId();
        const totalChunks = Math.max(1, Math.ceil(file.size / CHUNK_SIZE));

        for (let chunkIndex = 0; chunkIndex < totalChunks; chunkIndex++) {
            const start = chunkIndex * CHUNK_SIZE;
            const end = Math.min(file.size, start + CHUNK_SIZE);
            const blob = file.slice(start, end);

            const fd = new FormData();
            fd.append('upload_id', uploadId);
            fd.append('chunk_index', String(chunkIndex));
            fd.append('total_chunks', String(totalChunks));
            fd.append('file_name', file.name);
            fd.append('chunk', blob, `${file.name}.part`);

            const { data } = await window.axios.post(url, fd, {
                timeout: 0,
                onUploadProgress: (e) => {
                    if (typeof onProgress === 'function' && e.total) {
                        const chunkLoaded = Math.min(blob.size, Math.round((e.loaded / e.total) * blob.size));
                        const overall = uploadedBeforeCurrent + start + chunkLoaded;
                        onProgress(Math.min(99, Math.round((overall * 100) / totalBytes)));
                    }
                },
            });

            lastData = data;
        }

        uploadedBeforeCurrent += file.size || 0;
        if (typeof onProgress === 'function') {
            onProgress(Math.min(100, Math.round((uploadedBeforeCurrent * 100) / totalBytes)));
        }
    }

    return lastData;
}
