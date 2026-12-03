export function api(method, path, data) {
  return window.jQuery.ajax({
    method,
    url: path.startsWith('/api/v2/') ? path : '/api/v2/' + path.replace(/^\//, ''),
    data: data === undefined ? undefined : JSON.stringify(data),
    contentType: data === undefined ? false : 'application/json; charset=utf-8',
    dataType: 'json',
    headers: { Accept: 'application/json' }
  });
}

export function messageFrom(xhr, fallback) {
  return xhr?.responseJSON?.error?.message || fallback || 'Đã xảy ra lỗi. Vui lòng thử lại.';
}
