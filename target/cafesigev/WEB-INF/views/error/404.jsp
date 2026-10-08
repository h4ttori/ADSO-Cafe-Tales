<%@ page contentType="text/html;charset=UTF-8" language="java" isErrorPage="true" %>
<jsp:include page="/WEB-INF/views/layout/cabecera.jsp">
    <jsp:param name="titulo" value="No encontrada"/>
</jsp:include>
<section class="tarjeta">
    <h1>404 · Página no encontrada</h1>
    <p>La dirección que buscas no existe.</p>
    <p><a href="${pageContext.request.contextPath}/inicio">Volver al inicio</a></p>
</section>
<jsp:include page="/WEB-INF/views/layout/pie.jsp"/>
