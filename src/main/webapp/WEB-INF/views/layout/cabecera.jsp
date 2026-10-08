<%@ page contentType="text/html;charset=UTF-8" language="java" %>
<%@ taglib prefix="c" uri="jakarta.tags.core" %>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><c:out value="${empty param.titulo ? 'CaféSIGEV' : param.titulo}"/> · CaféSIGEV</title>
    <link rel="stylesheet" href="${pageContext.request.contextPath}/assets/css/estilos.css">
    <script src="${pageContext.request.contextPath}/assets/js/app.js" defer></script>
</head>
<body>
<header class="barra">
    <a class="marca" href="${pageContext.request.contextPath}/inicio">☕ CaféSIGEV</a>
    <jsp:include page="/WEB-INF/views/layout/menu.jsp"/>
</header>
<main class="contenido">
